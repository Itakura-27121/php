<?php use App\Common\Enum\PageLimit; use App\Common\Utility\StringUtility;
use Cake\Utility\Hash;
use App\Common\Enum\UserType;

$this->start('aside');
// サイドバー表示部分
echo $this->element('Portal/Bbs/side_menu');
$this->end();
?>
<div class="clearfix">
	<div id="commandContainer" class="flexbox-space-between">
		<ul id="commandAreaLeft" class="flexbox-flex-start">
			<!--コマンドリスト（左側）-->
			<?= $this->Form->postTag('一覧へ', ['action' => 'kensaku'],['class' => 'text-button command-button', 'data' => $hikitugiData], 'li') ?>
		</ul>
	</div>
</div>

<div id="messageContainer">
    <div class="flexbox-center">
        <h2 class="kanryoMessage"><?= $isUpdate ? '修正' : '投稿' ?>が完了しました。</h2><br>
        <?php if($isHukkatu): ?><h2 class="kanryoMessage">既に回答がある投稿先は削除されませんでした。</h2><?php endif; ?>
    </div>
</div>
