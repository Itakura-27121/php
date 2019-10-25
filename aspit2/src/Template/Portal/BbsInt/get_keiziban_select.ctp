<?= $this->Form->select('selBbs', $keiziban,[
		'class' => 'bbsSelect',
		'id' => 'bbsInput',
		'empty' => $this->request->getQuery('empty', true) ? '全ての掲示板' : false,
		'disabled' => $category == 0
]) ?>
