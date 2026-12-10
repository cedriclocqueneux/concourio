<?php
defined( 'ABSPATH' ) || exit;

/**
 * Widget « Concourio – mise en avant » (Apparence › Widgets), pour la barre latérale.
 */
class Concourio_Promo_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'concourio_promo',
			__( 'Concourio – giveaway promotion', 'concourio' ),
			array(
				'description'                 => __( 'Makes people want to enter a giveaway: image, prize, countdown and button to the giveaway page.', 'concourio' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	public function widget( $args, $instance ) {
		$html = Concourio_Promo::render(
			array(
				'id'     => isset( $instance['contest'] ) ? $instance['contest'] : 'auto',
				'layout' => isset( $instance['layout'] ) ? $instance['layout'] : 'card',
				'button' => isset( $instance['button'] ) ? $instance['button'] : '',
			)
		);
		if ( '' === $html ) {
			return; // Aucun concours en cours : le widget ne prend aucune place.
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public function form( $instance ) {
		$instance = wp_parse_args(
			(array) $instance,
			array(
				'title'   => '',
				'contest' => 'auto',
				'layout'  => 'card',
				'button'  => '',
			)
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Widget title (optional)', 'concourio' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'contest' ) ); ?>"><?php esc_html_e( 'Giveaway', 'concourio' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'contest' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'contest' ) ); ?>">
				<?php foreach ( Concourio_Promo::choices() as $c ) : ?>
					<option value="<?php echo esc_attr( $c['value'] ); ?>" <?php selected( (string) $instance['contest'], $c['value'] ); ?>><?php echo esc_html( $c['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>"><?php esc_html_e( 'Format', 'concourio' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'layout' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
				<option value="card" <?php selected( $instance['layout'], 'card' ); ?>><?php esc_html_e( 'Card (sidebar)', 'concourio' ); ?></option>
				<option value="banner" <?php selected( $instance['layout'], 'banner' ); ?>><?php esc_html_e( 'Wide banner (home page)', 'concourio' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'button' ) ); ?>"><?php esc_html_e( 'Button text (optional)', 'concourio' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'button' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'button' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['button'] ); ?>">
		</p>
		<p class="description"><?php esc_html_e( 'With “Automatic”, the widget shows the giveaway currently running and disappears when there is none.', 'concourio' ); ?></p>
		<?php
	}

	public function update( $new, $old ) {
		$contest = isset( $new['contest'] ) ? sanitize_text_field( $new['contest'] ) : 'auto';
		return array(
			'title'   => isset( $new['title'] ) ? sanitize_text_field( $new['title'] ) : '',
			'contest' => 'auto' === $contest ? 'auto' : (string) absint( $contest ),
			'layout'  => isset( $new['layout'] ) && 'banner' === $new['layout'] ? 'banner' : 'card',
			'button'  => isset( $new['button'] ) ? sanitize_text_field( $new['button'] ) : '',
		);
	}
}
