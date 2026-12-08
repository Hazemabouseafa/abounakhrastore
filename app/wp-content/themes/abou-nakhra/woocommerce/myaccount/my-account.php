<?php
/**
 * My Account Wrapper styled with Store Design System.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="card">
	<div class="abou-account-grid">
		<?php do_action( 'woocommerce_account_navigation' ); ?>
		<div class="woocommerce-MyAccount-content">
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
</div>
