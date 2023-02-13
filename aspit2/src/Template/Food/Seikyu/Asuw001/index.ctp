<script>
  editData = <?= json_encode($pagingData->data) ?>;
</script>
<?php
// 画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/asuw001.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/Asuw001.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
    <div class="contents">
        <?php // 相関エラー表示 ?>
          <div class="contents_inner">
          <?php if(!empty($arrErrorList['area'])): ?>
          <div class='error_area'>
            <ul>
              <li><?= implode('</li><li>', $arrErrorList['area']) ?></li>
            </ul>
          </div>
          <?php elseif(!empty($arrSuccessList)): ?>
            <div class='success_area'>
              <ul>
                <li><?= implode('</li><li>', $arrSuccessList) ?></li>
              </ul>
            </div>
          <?php endif; ?>
          <?php // 相関エラー表示 ?>
          <div class='btn_area'>
          </div>
          <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
            <dl class="table_input">
              <dt>
              承認フロー機能利用
              </dt>
              <dd class="item1 selbox_relative">
                <div class="cp_ipselect cp_sl02 w10">
                  <select id="sel_syonin_flow" name="sel_syonin_flow" class='js_syonin_flow'>
                    <?php foreach($arrSyoninFlowList as $key => $item): ?>
                    <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key === $arrDataParams['sel_syonin_flow']) echo "selected" ?>><?= h($item) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class='select_label'></span>
                  <?php if(!empty($arrErrorList['fields']['search']['sel_syonin_flow'])): ?>
                  <span class="error_area_item"><?= implode('<br/>', $arrErrorList['fields']['search']['sel_syonin_flow']) ?></span>
                  <?php endif; ?>
                </div>
              </dd>
            </dl>
            <div class='btn_area_commit'>
              <ul>
                <li>
                  <a href="javascript:register();" id="btn_Reg" name="btn_Reg" class="btn btn_green">更新</a>
                </li>
              </ul>
            </div>
          </div>
          <?= $this->AspitFood->formEnd(); ?>
      </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>
