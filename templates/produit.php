<?php
	style('gestion', array('style'));
	script('gestion', array('produit.app'));
?>
<div id="app">
	<div id="app-navigation">
		<?php print_unescaped($this->inc('navigation/index')); ?>
		<?php print_unescaped($this->inc('settings/index')); ?>
	</div>

	<div id="app-content">
		<div id="app-content-wrapper">
			<?php print_unescaped($this->inc('content/changelog')); ?>
			<?php print_unescaped($this->inc('modal/vat_exemption_reason_modal')); ?>
			<?php print_unescaped($this->inc('content/produit')); ?>
            <?php print_unescaped($this->inc('modal/custom_taxes')); ?>
		</div>
	</div>
</div>
