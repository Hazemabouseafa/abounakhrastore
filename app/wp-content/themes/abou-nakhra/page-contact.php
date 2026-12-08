<?php
/**
 * Template Name: تواصل معنا — سنتر أبو نخرة
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$store      = abou_nakhra_get_store_data();
$sent_ok    = false;
$form_error = '';

if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['an_contact_nonce'] ) ) {
	if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['an_contact_nonce'] ) ), 'an_contact_submit' ) ) {
		$cname = sanitize_text_field( wp_unslash( $_POST['contact_name'] ?? '' ) );
		$cphone = sanitize_text_field( wp_unslash( $_POST['contact_phone'] ?? '' ) );
		$cemail = sanitize_email( wp_unslash( $_POST['contact_email'] ?? '' ) );
		$csubj = sanitize_text_field( wp_unslash( $_POST['contact_subject'] ?? '' ) );
		$cmsg = sanitize_textarea_field( wp_unslash( $_POST['contact_message'] ?? '' ) );
		if ( '' === $cname || '' === $cphone || '' === $cmsg ) {
			$form_error = 'يرجى استكمال الاسم ورقم الموبايل ونص الرسالة.';
		} else {
			$inbox   = get_option( 'an_contact_messages', array() );
			$inbox   = is_array( $inbox ) ? $inbox : array();
			$inbox[] = array(
				'name'    => $cname,
				'phone'   => $cphone,
				'email'   => $cemail,
				'subject' => $csubj,
				'message' => $cmsg,
				'at'      => current_time( 'mysql' ),
			);
			update_option( 'an_contact_messages', array_slice( $inbox, -100 ), false );
			$sent_ok = true;
		}
	} else {
		$form_error = 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.';
	}
}
?>

<section class="page-hero">
	<div class="container">
		<?php abou_nakhra_breadcrumbs( array( array( 'label' => 'الرئيسية', 'url' => home_url( '/' ) ), array( 'label' => 'تواصل معنا' ) ) ); ?>
		<h1 class="page-title">تواصل معنا</h1>
		<p class="page-sub">عندك سؤال عن منتج أو محتاج مساعدة؟ يسعدنا تواصلك عبر الواتساب أو تليجرام أو زيارة الفرع.</p>
	</div>
</section>

<div class="container">
	<div class="contact__grid">
		<div class="contact__info">
			<a class="wa-card" href="<?php echo esc_url( abou_nakhra_wa_link( 'مرحباً سنتر أبو نخرة، أود الاستفسار.' ) ); ?>" target="_blank" rel="noopener">
				<span class="wa-card__icon"><?php echo abou_nakhra_svg_icon( 'wa', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span><strong>واتساب</strong><br><small>ابدأ محادثة واتساب مباشرة</small></span>
			</a>

			<ul class="info-list">
				<?php foreach ( (array) $store['whatsapp_numbers'] as $idx => $num ) : ?>
					<li>
						<span class="info-list__icon"><?php echo abou_nakhra_svg_icon( 'phone', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div>
							<span class="info-list__label">رقم واتساب وتواصل <?php echo esc_html( (string) ( $idx + 1 ) ); ?></span>
							<a href="<?php echo esc_url( abou_nakhra_wa_link( '', $num ) ); ?>" dir="ltr" target="_blank" rel="noopener"><?php echo esc_html( $num ); ?></a>
						</div>
					</li>
				<?php endforeach; ?>
				<li>
					<span class="info-list__icon"><?php echo abou_nakhra_svg_icon( 'pin', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<div>
						<span class="info-list__label">عنوان الفرع</span>
						<span class="info-list__value"><?php echo esc_html( $store['address_ar'] ); ?></span>
					</div>
				</li>
				<li>
					<span class="info-list__icon"><?php echo abou_nakhra_svg_icon( 'clock', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<div>
						<span class="info-list__label">مواعيد العمل</span>
						<span class="info-list__value"><?php echo esc_html( $store['hours_ar'] ); ?></span>
					</div>
				</li>
				<li>
					<span class="info-list__icon"><?php echo abou_nakhra_svg_icon( 'chat', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<div>
						<span class="info-list__label">قناة تليجرام</span>
						<a href="<?php echo esc_url( $store['telegram_url'] ?: 'https://t.me/abonakrh' ); ?>" dir="ltr" target="_blank" rel="noopener"><?php echo esc_html( $store['telegram_url'] ?: 'https://t.me/abonakrh' ); ?></a>
					</div>
				</li>
			</ul>
		</div>

		<div class="card">
			<?php if ( $sent_ok ) : ?>
				<div class="form-success">
					<?php echo abou_nakhra_svg_icon( 'wa', 42 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<h2>تم استلام رسالتك بنجاح</h2>
					<p>شكراً لتواصلك مع <?php echo esc_html( $store['store_name_ar'] ); ?>، سيتواصل معك فريقنا في أقرب وقت.</p>
				</div>
			<?php else : ?>
				<h2 class="card__title">ابعت لنا رسالة</h2>
				<?php if ( $form_error ) : ?>
					<div class="woocommerce-error" role="alert"><?php echo esc_html( $form_error ); ?></div>
				<?php endif; ?>
				<form method="post" class="form-grid">
					<?php wp_nonce_field( 'an_contact_submit', 'an_contact_nonce' ); ?>
					<div class="field">
						<label class="field__label" for="an-c-name">الاسم</label>
						<input class="field__control" type="text" id="an-c-name" name="contact_name" required autocomplete="name">
					</div>
					<div class="field">
						<label class="field__label" for="an-c-phone">رقم الموبايل</label>
						<input class="field__control" type="tel" id="an-c-phone" name="contact_phone" placeholder="01XXXXXXXXX" required autocomplete="tel">
					</div>
					<div class="field">
						<label class="field__label" for="an-c-email">البريد الإلكتروني (اختياري)</label>
						<input class="field__control" type="email" id="an-c-email" name="contact_email" autocomplete="email">
					</div>
					<div class="field">
						<label class="field__label" for="an-c-subject">الموضوع</label>
						<select class="field__control" id="an-c-subject" name="contact_subject">
							<option value="استفسار عن منتج">استفسار عن منتج</option>
							<option value="طلب أو توفر منتج">طلب أو توفر منتج</option>
							<option value="اقتراح أو ملاحظة">اقتراح أو ملاحظة</option>
							<option value="أخرى">أخرى</option>
						</select>
					</div>
					<div class="field form-grid__full">
						<label class="field__label" for="an-c-msg">رسالتك</label>
						<textarea class="field__control" id="an-c-msg" name="contact_message" required></textarea>
					</div>
					<div class="form-grid__full">
						<button type="submit" class="btn btn--primary btn--lg">إرسال الرسالة</button>
					</div>
				</form>
			<?php endif; ?>
		</div>
	</div>
</div>

<?php
get_footer();
