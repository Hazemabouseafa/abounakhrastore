<?php
/**
 * Main fallback template.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="page-hero">
	<div class="container">
		<?php abou_nakhra_breadcrumbs( array( array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ), array( 'label' => get_the_title() ) ) ); ?>
		<h1 class="page-title"><?php the_title(); ?></h1>
	</div>
</div>
<div class="container">
	<?php while ( have_posts() ) : the_post(); ?>
		<div class="card"><?php the_content(); ?></div>
	<?php endwhile; ?>
</div>
<?php
get_footer();
