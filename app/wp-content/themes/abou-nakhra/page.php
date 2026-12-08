<?php
/**
 * Standard Page Template (Wishlist, Order Tracking, Policies, Cart/Checkout/Account wrapper).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="page-hero page-hero--compact">
	<div class="container">
		<?php
		abou_nakhra_breadcrumbs(
			array(
				array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ),
				array( 'label' => get_the_title() ),
			)
		);
		?>
		<h1 class="page-title"><?php the_title(); ?></h1>
	</div>
</div>

<div class="container">
	<?php
	while ( have_posts() ) :
		the_post();
		$is_wc = ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() );
		if ( $is_wc ) {
			the_content();
		} else {
			echo '<div class="card" style="line-height:1.9;">';
			the_content();
			echo '</div>';
		}
	endwhile;
	?>
</div>
<?php
get_footer();
