<?php
/**
 * Beheeromgeving: instellingen, leadlijst en acties.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class YLA_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_yla_manual_run', array( $this, 'handle_manual_run' ) );
		add_action( 'admin_post_yla_update_status', array( $this, 'handle_update_status' ) );
	}

	/**
	 * Voegt menupagina's toe.
	 */
	public function menu() {
		add_menu_page(
			__( 'Lead Agent', 'youi-lead-agent' ),
			__( 'Lead Agent', 'youi-lead-agent' ),
			'manage_options',
			'youi-lead-agent-leads',
			array( $this, 'render_leads_page' ),
			'dashicons-search',
			58
		);

		add_submenu_page(
			'youi-lead-agent-leads',
			__( 'Leads', 'youi-lead-agent' ),
			__( 'Leads', 'youi-lead-agent' ),
			'manage_options',
			'youi-lead-agent-leads',
			array( $this, 'render_leads_page' )
		);

		add_submenu_page(
			'youi-lead-agent-leads',
			__( 'Instellingen', 'youi-lead-agent' ),
			__( 'Instellingen', 'youi-lead-agent' ),
			'manage_options',
			'youi-lead-agent-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registreert de instellingen met sanitisatie.
	 */
	public function register_settings() {
		register_setting(
			'yla_settings_group',
			YLA_OPTION,
			array( $this, 'sanitize_settings' )
		);
	}

	/**
	 * Sanitiseert binnenkomende instellingen.
	 *
	 * @param array $input Ruwe invoer.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults = yla_default_settings();
		$out      = array();

		$out['api_key']         = isset( $input['api_key'] ) ? sanitize_text_field( $input['api_key'] ) : '';
		$out['search_terms']    = isset( $input['search_terms'] ) ? sanitize_textarea_field( $input['search_terms'] ) : '';
		$out['locations']       = isset( $input['locations'] ) ? sanitize_textarea_field( $input['locations'] ) : '';
		$out['max_per_query']   = isset( $input['max_per_query'] ) ? min( 60, max( 1, absint( $input['max_per_query'] ) ) ) : 20;
		$out['autorun_enabled'] = empty( $input['autorun_enabled'] ) ? 0 : 1;

		$allowed_schedules = array_keys( wp_get_schedules() );
		$out['schedule']    = ( isset( $input['schedule'] ) && in_array( $input['schedule'], $allowed_schedules, true ) )
			? $input['schedule']
			: 'daily';

		$out['notify_email'] = isset( $input['notify_email'] ) && is_email( $input['notify_email'] )
			? sanitize_email( $input['notify_email'] )
			: get_option( 'admin_email' );

		$out['my_company']    = isset( $input['my_company'] ) ? sanitize_text_field( $input['my_company'] ) : $defaults['my_company'];
		$out['sender_name']   = isset( $input['sender_name'] ) ? sanitize_text_field( $input['sender_name'] ) : '';
		$out['email_subject'] = isset( $input['email_subject'] ) ? sanitize_text_field( $input['email_subject'] ) : $defaults['email_subject'];
		$out['email_body']    = isset( $input['email_body'] ) ? sanitize_textarea_field( $input['email_body'] ) : $defaults['email_body'];

		return $out;
	}

	/**
	 * Handler voor de handmatige zoekronde.
	 */
	public function handle_manual_run() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Onvoldoende rechten.', 'youi-lead-agent' ) );
		}
		check_admin_referer( 'yla_manual_run' );

		$stats = YLA_Plugin::instance()->run_search( true );

		$args = array(
			'page'  => 'youi-lead-agent-leads',
			'found' => (int) $stats['found'],
			'added' => (int) $stats['added'],
		);
		if ( ! empty( $stats['errors'] ) ) {
			$args['yla_error'] = rawurlencode( implode( ' | ', array_slice( $stats['errors'], 0, 3 ) ) );
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handler voor het bijwerken van een leadstatus.
	 */
	public function handle_update_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Onvoldoende rechten.', 'youi-lead-agent' ) );
		}
		$id = isset( $_GET['lead'] ) ? absint( $_GET['lead'] ) : 0;
		check_admin_referer( 'yla_update_status_' . $id );

		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		YLA_Leads::update_status( $id, $status );

		wp_safe_redirect( add_query_arg( array( 'page' => 'youi-lead-agent-leads' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Rendert de instellingenpagina.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s          = yla_get_settings();
		$schedules  = wp_get_schedules();
		$next       = wp_next_scheduled( YLA_CRON_HOOK );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Lead Agent — Instellingen', 'youi-lead-agent' ); ?></h1>

			<?php if ( $next ) : ?>
				<p><em><?php
					printf(
						/* translators: %s: datum/tijd. */
						esc_html__( 'Volgende automatische zoekronde: %s', 'youi-lead-agent' ),
						esc_html( date_i18n( 'd-m-Y H:i', $next ) )
					);
				?></em></p>
			<?php else : ?>
				<p><em><?php esc_html_e( 'Automatisch zoeken staat uit.', 'youi-lead-agent' ); ?></em></p>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'yla_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="yla_api_key"><?php esc_html_e( 'Google Places API-sleutel', 'youi-lead-agent' ); ?></label></th>
						<td>
							<input name="<?php echo esc_attr( YLA_OPTION ); ?>[api_key]" id="yla_api_key" type="password" class="regular-text" value="<?php echo esc_attr( $s['api_key'] ); ?>" autocomplete="off" />
							<p class="description"><?php esc_html_e( 'Maak een sleutel aan in Google Cloud met de Places API ingeschakeld.', 'youi-lead-agent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_search_terms"><?php esc_html_e( 'Zoektermen', 'youi-lead-agent' ); ?></label></th>
						<td>
							<textarea name="<?php echo esc_attr( YLA_OPTION ); ?>[search_terms]" id="yla_search_terms" rows="4" class="large-text" placeholder="accountantskantoor&#10;makelaar&#10;bouwbedrijf"><?php echo esc_textarea( $s['search_terms'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Eén zoekterm per regel (type bedrijf/branche).', 'youi-lead-agent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_locations"><?php esc_html_e( 'Locaties', 'youi-lead-agent' ); ?></label></th>
						<td>
							<textarea name="<?php echo esc_attr( YLA_OPTION ); ?>[locations]" id="yla_locations" rows="4" class="large-text" placeholder="Utrecht&#10;Amersfoort&#10;Hilversum"><?php echo esc_textarea( $s['locations'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Eén plaats/regio per regel. Elke zoekterm wordt met elke locatie gecombineerd.', 'youi-lead-agent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_max"><?php esc_html_e( 'Max. resultaten per zoekopdracht', 'youi-lead-agent' ); ?></label></th>
						<td><input name="<?php echo esc_attr( YLA_OPTION ); ?>[max_per_query]" id="yla_max" type="number" min="1" max="60" value="<?php echo esc_attr( $s['max_per_query'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Automatisch zoeken', 'youi-lead-agent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( YLA_OPTION ); ?>[autorun_enabled]" value="1" <?php checked( ! empty( $s['autorun_enabled'] ) ); ?> />
								<?php esc_html_e( 'Draai automatisch volgens onderstaand schema', 'youi-lead-agent' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_schedule"><?php esc_html_e( 'Schema', 'youi-lead-agent' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( YLA_OPTION ); ?>[schedule]" id="yla_schedule">
								<?php foreach ( $schedules as $key => $sched ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['schedule'], $key ); ?>><?php echo esc_html( $sched['display'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_notify"><?php esc_html_e( 'Meldingen sturen naar', 'youi-lead-agent' ); ?></label></th>
						<td><input name="<?php echo esc_attr( YLA_OPTION ); ?>[notify_email]" id="yla_notify" type="email" class="regular-text" value="<?php echo esc_attr( $s['notify_email'] ); ?>" /></td>
					</tr>

					<tr><th colspan="2"><hr><h2><?php esc_html_e( 'Concept-mail sjabloon', 'youi-lead-agent' ); ?></h2></th></tr>
					<tr>
						<th scope="row"><label for="yla_my_company"><?php esc_html_e( 'Jouw bedrijfsnaam', 'youi-lead-agent' ); ?></label></th>
						<td><input name="<?php echo esc_attr( YLA_OPTION ); ?>[my_company]" id="yla_my_company" type="text" class="regular-text" value="<?php echo esc_attr( $s['my_company'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_sender"><?php esc_html_e( 'Afzendernaam', 'youi-lead-agent' ); ?></label></th>
						<td><input name="<?php echo esc_attr( YLA_OPTION ); ?>[sender_name]" id="yla_sender" type="text" class="regular-text" value="<?php echo esc_attr( $s['sender_name'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_subject"><?php esc_html_e( 'Onderwerp', 'youi-lead-agent' ); ?></label></th>
						<td><input name="<?php echo esc_attr( YLA_OPTION ); ?>[email_subject]" id="yla_subject" type="text" class="large-text" value="<?php echo esc_attr( $s['email_subject'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="yla_body"><?php esc_html_e( 'Tekst', 'youi-lead-agent' ); ?></label></th>
						<td>
							<textarea name="<?php echo esc_attr( YLA_OPTION ); ?>[email_body]" id="yla_body" rows="10" class="large-text"><?php echo esc_textarea( $s['email_body'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Beschikbare placeholders: {company}, {location}, {website}, {my_company}, {sender_name}', 'youi-lead-agent' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Rendert de leadlijst met concept-mails.
	 */
	public function render_leads_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Meldingen na een handmatige run.
		if ( isset( $_GET['added'] ) ) {
			$added = absint( $_GET['added'] );
			$found = isset( $_GET['found'] ) ? absint( $_GET['found'] ) : 0;
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html( sprintf( __( 'Zoekronde klaar: %1$d resultaten bekeken, %2$d nieuwe leads toegevoegd.', 'youi-lead-agent' ), $found, $added ) )
			);
		}
		if ( isset( $_GET['yla_error'] ) ) {
			printf(
				'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
				esc_html( sanitize_text_field( wp_unslash( $_GET['yla_error'] ) ) )
			);
		}

		$view_id = isset( $_GET['yla_view'] ) ? absint( $_GET['yla_view'] ) : 0;
		$leads   = YLA_Leads::get_leads( array( 'limit' => 200 ) );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Lead Agent — Leads', 'youi-lead-agent' ); ?></h1>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-left:10px;">
				<input type="hidden" name="action" value="yla_manual_run" />
				<?php wp_nonce_field( 'yla_manual_run' ); ?>
				<?php submit_button( __( 'Nu zoeken', 'youi-lead-agent' ), 'primary', 'submit', false ); ?>
			</form>

			<p>
				<?php
				printf(
					esc_html__( 'Totaal: %1$d leads — nieuw: %2$d, benaderd: %3$d.', 'youi-lead-agent' ),
					(int) YLA_Leads::count(),
					(int) YLA_Leads::count( 'new' ),
					(int) YLA_Leads::count( 'contacted' )
				);
				?>
			</p>

			<?php if ( $view_id ) : ?>
				<?php $this->render_draft_box( $view_id ); ?>
			<?php endif; ?>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Bedrijf', 'youi-lead-agent' ); ?></th>
						<th><?php esc_html_e( 'Adres', 'youi-lead-agent' ); ?></th>
						<th><?php esc_html_e( 'Telefoon', 'youi-lead-agent' ); ?></th>
						<th><?php esc_html_e( 'Website', 'youi-lead-agent' ); ?></th>
						<th><?php esc_html_e( 'Status', 'youi-lead-agent' ); ?></th>
						<th><?php esc_html_e( 'Acties', 'youi-lead-agent' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $leads ) ) : ?>
					<tr><td colspan="6"><?php esc_html_e( 'Nog geen leads. Stel je zoektermen in en start een zoekronde.', 'youi-lead-agent' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $leads as $lead ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $lead->name ); ?></strong></td>
							<td><?php echo esc_html( $lead->address ); ?></td>
							<td><?php echo esc_html( $lead->phone ); ?></td>
							<td>
								<?php if ( $lead->website ) : ?>
									<a href="<?php echo esc_url( $lead->website ); ?>" target="_blank" rel="noopener noreferrer nofollow"><?php esc_html_e( 'bezoek', 'youi-lead-agent' ); ?></a>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $this->status_label( $lead->status ) ); ?></td>
							<td>
								<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'youi-lead-agent-leads', 'yla_view' => $lead->id ), admin_url( 'admin.php' ) ) ); ?>#yla-draft"><?php esc_html_e( 'Concept-mail', 'youi-lead-agent' ); ?></a>
								<?php
								$contacted_url = wp_nonce_url(
									add_query_arg(
										array( 'action' => 'yla_update_status', 'lead' => $lead->id, 'status' => 'contacted' ),
										admin_url( 'admin-post.php' )
									),
									'yla_update_status_' . $lead->id
								);
								$archive_url   = wp_nonce_url(
									add_query_arg(
										array( 'action' => 'yla_update_status', 'lead' => $lead->id, 'status' => 'archived' ),
										admin_url( 'admin-post.php' )
									),
									'yla_update_status_' . $lead->id
								);
								?>
								| <a href="<?php echo esc_url( $contacted_url ); ?>"><?php esc_html_e( 'benaderd', 'youi-lead-agent' ); ?></a>
								| <a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'archiveer', 'youi-lead-agent' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Rendert de concept-mail van één lead met een mailto-knop.
	 *
	 * @param int $id Lead id.
	 */
	private function render_draft_box( $id ) {
		$lead = YLA_Leads::get( $id );
		if ( ! $lead ) {
			return;
		}

		$mailto = 'mailto:?subject=' . rawurlencode( $lead->draft_subject ) . '&body=' . rawurlencode( $lead->draft_body );
		?>
		<div id="yla-draft" class="notice notice-info" style="padding:15px;">
			<h2 style="margin-top:0;"><?php echo esc_html( sprintf( __( 'Concept-mail voor %s', 'youi-lead-agent' ), $lead->name ) ); ?></h2>
			<p>
				<label><strong><?php esc_html_e( 'Onderwerp', 'youi-lead-agent' ); ?></strong></label><br>
				<input type="text" class="large-text" readonly value="<?php echo esc_attr( $lead->draft_subject ); ?>" onclick="this.select();" />
			</p>
			<p>
				<label><strong><?php esc_html_e( 'Tekst', 'youi-lead-agent' ); ?></strong></label><br>
				<textarea class="large-text" rows="10" readonly onclick="this.select();"><?php echo esc_textarea( $lead->draft_body ); ?></textarea>
			</p>
			<p>
				<a class="button button-primary" href="<?php echo esc_attr( $mailto ); ?>"><?php esc_html_e( 'Open in e-mailprogramma', 'youi-lead-agent' ); ?></a>
				<span class="description"><?php esc_html_e( 'Vul zelf de ontvanger in en controleer de tekst voordat je verstuurt.', 'youi-lead-agent' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Leesbaar label voor een status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private function status_label( $status ) {
		$labels = array(
			'new'       => __( 'Nieuw', 'youi-lead-agent' ),
			'contacted' => __( 'Benaderd', 'youi-lead-agent' ),
			'archived'  => __( 'Gearchiveerd', 'youi-lead-agent' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}
}
