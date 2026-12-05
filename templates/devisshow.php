<?php
	style('gestion', array('style'));
	script('gestion', array('devisShow.app'));
?>

<div id="app">
	<div id="app-navigation">
		<?php print_unescaped($this->inc('navigation/index')); ?>
		<?php print_unescaped($this->inc('settings/index')); ?>
	</div>

	<div id="app-content">
		<div id="app-content-wrapper">
			<?php print_unescaped($this->inc('content/changelog')); ?>
			<?php print_unescaped($this->inc('content/devisshow')); ?>
            <?php print_unescaped($this->inc('modal/custom_taxes')); ?>
			<?php print_unescaped($this->inc('modal/product_selector_modal')); ?>
		</div>
	</div>
</div>
