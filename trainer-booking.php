<?php
/**
 * Plugin Name: Trainer Booking
 * Plugin URI:  https://example.com/
 * Description: Prosty formularz zgłoszeniowy dla rezerwacji treningu.
 * Version:     1.0.0
 * Author:      Trainer Booking
 * License:     GPL-2.0-or-later
 * Text Domain: trainer-booking
 *
 * @package TrainerBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Obsługuje formularz rezerwacji: pobiera dane, waliduje nonce i pola oraz zapisuje rezerwację.
 * W przypadku błędów zwraca komunikat i zachowuje wpisane wartości, a po sukcesie pokazuje potwierdzenie.
 *
 * @return string
 */
function trainer_booking_render_form_shortcode() {
	$success_message = '';
	$error_message   = '';
	$old_name        = '';
	$old_email       = '';
	$old_date        = '';
	$old_time        = '';
	$old_goal        = '';

	if ( ! isset( $_POST['trainer_booking_submitted'] ) ) {
		$old_date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
		$old_time = isset( $_GET['time'] ) ? sanitize_text_field( wp_unslash( $_GET['time'] ) ) : '';
	}

	if (
		'POST' === $_SERVER['REQUEST_METHOD'] &&
		isset( $_POST['trainer_booking_submitted'] )
	) {
		$nonce = isset( $_POST['trainer_booking_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['trainer_booking_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'trainer_booking_submit' ) ) {
			$error_message = __( 'Wystąpił błąd weryfikacji formularza. Spróbuj ponownie.', 'trainer-booking' );
		} else {
			$name  = isset( $_POST['trainer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['trainer_name'] ) ) : '';
			$email = isset( $_POST['trainer_email'] ) ? sanitize_email( wp_unslash( $_POST['trainer_email'] ) ) : '';
			$date  = isset( $_POST['trainer_date'] ) ? sanitize_text_field( wp_unslash( $_POST['trainer_date'] ) ) : '';
			$time  = isset( $_POST['trainer_time'] ) ? sanitize_text_field( wp_unslash( $_POST['trainer_time'] ) ) : '';
			$goal  = isset( $_POST['trainer_goal'] ) ? sanitize_text_field( wp_unslash( $_POST['trainer_goal'] ) ) : '';

			$old_name  = $name;
			$old_email = $email;
			$old_date  = $date;
			$old_time  = $time;
			$old_goal  = $goal;

			if ( empty( $name ) || empty( $email ) || empty( $date ) || empty( $time ) || empty( $goal ) ) {
				$error_message = __( 'Wszystkie pola formularza są wymagane.', 'trainer-booking' );
			} elseif ( ! is_email( $email ) ) {
				$error_message = __( 'Podany adres email jest nieprawidłowy.', 'trainer-booking' );
			} else {
				$trainer_date = $date;
				$trainer_time = $time;

				$today = current_time( 'Y-m-d' );

				if ( $date < $today ) {
					$error_message = __( 'Nie możesz zarezerwować terminu w przeszłości.', 'trainer-booking' );
				} else {
					$existing_booking_query = new WP_Query(
						array(
							'post_type'      => 'trainer_booking',
							'post_status'    => 'publish',
							'posts_per_page' => 1,
							'meta_query'     => array(
								'relation' => 'AND',
								array(
									'key'     => '_trainer_booking_date',
									'value'   => $trainer_date,
									'compare' => '=',
								),
								array(
									'key'     => '_trainer_booking_time',
									'value'   => $trainer_time,
									'compare' => '=',
								),
							),
						)
					);

					if ( $existing_booking_query->have_posts() ) {
						$error_message = __( 'Ten termin jest już zajęty. Wybierz proszę inny.', 'trainer-booking' );
					} else {
						wp_reset_postdata();

						$post_title = sprintf(
							/* translators: 1: client name, 2: preferred date, 3: preferred time */
							__( 'Rezerwacja: %1$s – %2$s %3$s', 'trainer-booking' ),
							$name,
							$date,
							$time
						);

						$post_id = wp_insert_post(
							array(
								'post_type'   => 'trainer_booking',
								'post_status' => 'publish',
								'post_title'  => $post_title,
							),
							true
						);

						if ( is_wp_error( $post_id ) || 0 === $post_id ) {
							$error_message = __( 'Wystąpił błąd podczas zapisywania rezerwacji. Spróbuj ponownie później.', 'trainer-booking' );
						} else {
							update_post_meta( $post_id, '_trainer_booking_name', $name );
							update_post_meta( $post_id, '_trainer_booking_email', $email );
							update_post_meta( $post_id, '_trainer_booking_date', $date );
							update_post_meta( $post_id, '_trainer_booking_time', $time );
							update_post_meta( $post_id, '_trainer_booking_goal', $goal );

							$success_message = __( 'Dziękujemy za zgłoszenie – wkrótce się odezwiemy.', 'trainer-booking' );
						}
					}
				}
			}
		}
	}

	ob_start();
	?>
	<div class="trainer-booking-form-wrapper">
		<?php if ( ! empty( $success_message ) ) : ?>
			<p class="trainer-booking-success"><?php echo esc_html( $success_message ); ?></p>
		<?php elseif ( ! empty( $error_message ) ) : ?>
			<p class="trainer-booking-error"><?php echo esc_html( $error_message ); ?></p>
		<?php endif; ?>

		<form method="post">
			<p>
				<label for="trainer_booking_name"><?php esc_html_e( 'Imię', 'trainer-booking' ); ?></label><br />
				<input type="text" id="trainer_booking_name" name="trainer_name" value="<?php echo esc_attr( $old_name ); ?>" required />
			</p>

			<p>
				<label for="trainer_booking_email"><?php esc_html_e( 'Email', 'trainer-booking' ); ?></label><br />
				<input type="email" id="trainer_booking_email" name="trainer_email" value="<?php echo esc_attr( $old_email ); ?>" required />
			</p>

			<p>
				<label for="trainer_booking_date"><?php esc_html_e( 'Preferowana data', 'trainer-booking' ); ?></label><br />
				<input type="date" id="trainer_booking_date" name="trainer_date" value="<?php echo esc_attr( $old_date ); ?>" readonly required />
			</p>

			<p>
				<label for="trainer_booking_time"><?php esc_html_e( 'Preferowana godzina', 'trainer-booking' ); ?></label><br />
				<input type="hidden" name="trainer_time" value="<?php echo esc_attr( $old_time ); ?>" />
				<span class="trainer-booking-time-value"><?php echo esc_html( $old_time ); ?></span>
			</p>

			<p>
				<label for="trainer_booking_goal"><?php esc_html_e( 'Cel treningu', 'trainer-booking' ); ?></label><br />
				<textarea id="trainer_booking_goal" name="trainer_goal" rows="4" required><?php echo esc_textarea( $old_goal ); ?></textarea>
			</p>

			<?php wp_nonce_field( 'trainer_booking_submit', 'trainer_booking_nonce' ); ?>
			<input type="hidden" name="trainer_booking_submitted" value="1" />
			<p>
				<button type="submit"><?php esc_html_e( 'Wyślij', 'trainer-booking' ); ?></button>
			</p>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'trainer_booking_form', 'trainer_booking_render_form_shortcode' );

/**
 * Registers custom post type for trainer bookings.
 */
function trainer_booking_register_cpt() {
	register_post_type(
		'trainer_booking',
		array(
			'labels'              => array(
				'name'          => __( 'Rezerwacje', 'trainer-booking' ),
				'singular_name' => __( 'Rezerwacja', 'trainer-booking' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-calendar',
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => true,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'supports'            => array( 'title', 'editor' ),
		)
	);
}
add_action( 'init', 'trainer_booking_register_cpt' );

/**
 * Dodaje kolumny z najważniejszymi danymi rezerwacji na liście wpisów typu trainer_booking.
 * Rozszerza widok admina bez usuwania standardowych kolumn WordPressa.
 *
 * @param array<string,string> $columns Existing columns.
 *
 * @return array<string,string>
 */
function trainer_booking_add_custom_columns( $columns ) {
	$columns['trainer_booking_client_name']  = __( 'Imię klienta', 'trainer-booking' );
	$columns['trainer_booking_client_email'] = __( 'Email', 'trainer-booking' );
	$columns['trainer_booking_date']         = __( 'Data', 'trainer-booking' );
	$columns['trainer_booking_time']         = __( 'Godzina', 'trainer-booking' );
	$columns['trainer_booking_goal']         = __( 'Cel treningu', 'trainer-booking' );

	return $columns;
}
add_filter( 'manage_trainer_booking_posts_columns', 'trainer_booking_add_custom_columns' );

/**
 * Wyświetla wartości metadanych rezerwacji w niestandardowych kolumnach panelu administracyjnego.
 * Każda kolumna pokazuje konkretne pole: imię, email, datę, godzinę lub cel treningu.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post ID.
 */
function trainer_booking_render_custom_column( $column, $post_id ) {
	switch ( $column ) {
		case 'trainer_booking_client_name':
			echo esc_html( get_post_meta( $post_id, '_trainer_booking_name', true ) );
			break;
		case 'trainer_booking_client_email':
			echo esc_html( get_post_meta( $post_id, '_trainer_booking_email', true ) );
			break;
		case 'trainer_booking_date':
			echo esc_html( get_post_meta( $post_id, '_trainer_booking_date', true ) );
			break;
		case 'trainer_booking_time':
			echo esc_html( get_post_meta( $post_id, '_trainer_booking_time', true ) );
			break;
		case 'trainer_booking_goal':
			echo esc_html( get_post_meta( $post_id, '_trainer_booking_goal', true ) );
			break;
	}
}
add_action( 'manage_trainer_booking_posts_custom_column', 'trainer_booking_render_custom_column', 10, 2 );

/**
 * Generuje tygodniowy grafik dostępności trenera na podstawie istniejących rezerwacji.
 * Pokazuje zajęte sloty oraz linki do rezerwacji wolnych terminów.
 *
 * @return string
 */
function trainer_booking_render_schedule_shortcode() {
	$base_timestamp = current_time( 'timestamp' );
	$days           = array();
	$booking_page_url = home_url( '/przykladowa-strona/' );

	for ( $i = 0; $i < 7; $i++ ) {
		$day_timestamp = strtotime( sprintf( '+%d day', $i ), $base_timestamp );

		$days[] = array(
			'date'      => date_i18n( 'Y-m-d', $day_timestamp ),
			'label'     => date_i18n( 'Y-m-d', $day_timestamp ),
			'weekday'   => date_i18n( 'D', $day_timestamp ),
			'timestamp' => $day_timestamp,
		);
	}

	$start_date = $days[0]['date'];
	$end_date   = $days[ count( $days ) - 1 ]['date'];

	$booked_slots = array();

	$query = new WP_Query(
		array(
			'post_type'      => 'trainer_booking',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				array(
					'key'     => '_trainer_booking_date',
					'value'   => array( $start_date, $end_date ),
					'compare' => 'BETWEEN',
					'type'    => 'DATE',
				),
			),
		)
	);

	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();

			$date = get_post_meta( get_the_ID(), '_trainer_booking_date', true );
			$time = get_post_meta( get_the_ID(), '_trainer_booking_time', true );

			if ( ! empty( $date ) && ! empty( $time ) ) {
				if ( ! isset( $booked_slots[ $date ] ) ) {
					$booked_slots[ $date ] = array();
				}

				$booked_slots[ $date ][ $time ] = true;
			}
		}
		wp_reset_postdata();
	}

	$hours = array();
	for ( $hour = 8; $hour <= 20; $hour++ ) {
		$hours[] = sprintf( '%02d:00', $hour );
	}

	ob_start();
	?>
	<style>
		.trainer-schedule-table {
			border-collapse: collapse;
			width: 100%;
			max-width: 100%;
		}

		.trainer-schedule-table th,
		.trainer-schedule-table td {
			border: 1px solid #ddd;
			padding: 8px;
			text-align: center;
		}

		.trainer-schedule-table th {
			background-color: #f5f5f5;
			font-weight: 600;
		}

		.trainer-slot-booked {
			background-color: #e74c3c;
			color: #ffffff;
		}

		.trainer-slot-free {
			background-color: #2ecc71;
			color: #ffffff;
		}
	</style>
	<table class="trainer-schedule-table">
		<thead>
			<tr>
				<th><?php echo esc_html( __( 'Godzina', 'trainer-booking' ) ); ?></th>
				<?php foreach ( $days as $day ) : ?>
					<th>
						<?php
						echo esc_html( $day['label'] );
						echo ' ';
						echo esc_html( $day['weekday'] );
						?>
					</th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $hours as $hour_label ) : ?>
				<tr>
					<td><?php echo esc_html( $hour_label ); ?></td>
					<?php foreach ( $days as $day ) : ?>
						<?php
						$current_date = $day['date'];
						$current_time = $hour_label;
						$is_booked    = isset( $booked_slots[ $current_date ], $booked_slots[ $current_date ][ $current_time ] ) && true === $booked_slots[ $current_date ][ $current_time ];
						$booking_link = $booking_page_url . '?date=' . rawurlencode( $current_date ) . '&time=' . rawurlencode( $current_time );
						?>
						<?php if ( $is_booked ) : ?>
							<td class="trainer-slot-booked">
								<?php echo esc_html( __( 'Zajęty', 'trainer-booking' ) ); ?>
							</td>
						<?php else : ?>
							<td>
								<a class="trainer-slot-free" href="<?php echo esc_url( $booking_link ); ?>">
									<?php echo esc_html( __( 'Zarezerwuj', 'trainer-booking' ) ); ?>
								</a>
							</td>
						<?php endif; ?>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php

	return (string) ob_get_clean();
}
add_shortcode( 'trainer_schedule', 'trainer_booking_render_schedule_shortcode' );

